<?php

namespace Modules\Api\Controllers;

use App\Modules\PublicPage;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\ResponseInterface;
use Config\App;
use Modules\Api\Services\Keys;
use Modules\Api\Services\Mapping;
use Modules\Catalog\Models\ProductModel;
use Modules\Catalog\Services\Translations;
use Modules\Channels\Services\CatalogFields;
use Modules\Channels\Services\ChannelException;
use Modules\Channels\Services\ProductExport;
use Modules\Channels\Services\ProductImport;
use Modules\Passports\Models\PassportModel;

/**
 * For other systems: Authorization: Bearer {key}. Everything is JSON. The key says which company it is, and no answer
 * depends on a session.
 */
class ApiController extends Controller implements PublicPage
{
    private const PER_MINUTE = 120;
    private const BAD_PER_MINUTE = 20;
    private const PER_PAGE = 50;
    private const MAX_PER_PAGE = 100;
    private const MAX_ITEMS = 500;
    private const MAX_BYTES = 5242880;
    private const STATUS = ['active', 'draft', 'archived', 'all'];

    public function products(): ResponseInterface
    {
        return $this->answer(function (array $key): ResponseInterface {
            $status = $this->request->getGet('status') ?? 'active';
            if (!in_array($status, self::STATUS, true)) {
                return $this->error(400, 'bad_status', lang('Api.bad_status', [implode(', ', self::STATUS)]));
            }
            [$page, $size] = $this->page();
            $where = $status === 'all' ? [] : ['status' => $status];
            $total = model(ProductModel::class, false)->where($where)->countAllResults();
            $ids = array_column(model(ProductModel::class, false)->select('id')->where($where)->orderBy('id')->findAll($size, ($page - 1) * $size), 'id');

            return $this->list($this->export($key, $ids), $page, $size, $total);
        });
    }

    public function product(string ...$sku): ResponseInterface
    {
        return $this->answer(function (array $key) use ($sku): ResponseInterface {
            $row = model(ProductModel::class, false)->select('id')->where('sku', rawurldecode(implode('/', $sku)))->first();
            $items = $row ? $this->export($key, [$row['id']]) : [];

            return $items === [] ? $this->error(404, 'not_found', lang('Api.not_found')) : $this->response->setJSON(['data' => $items[0]]);
        });
    }

    /** Creates the products that do not exist and updates the others, found by their SKU. */
    public function save(): ResponseInterface
    {
        return $this->answer(function (array $key): ResponseInterface {
            if ($key['access'] !== 'write') {
                return $this->error(403, 'read_only_key', lang('Api.read_only_key'));
            }
            if ($key['read_only']) {
                return $this->error(403, 'plan_ended', lang('Plan.change_refused'));
            }
            $body = (string) $this->request->getBody();
            if (strlen($body) > self::MAX_BYTES) {
                return $this->error(413, 'too_big', lang('Channels.too_big', [self::MAX_BYTES / 1048576]));
            }
            $data = json_decode($body, true, 32, JSON_BIGINT_AS_STRING);
            $items = is_array($data) ? $data['products'] ?? $data : null;
            if (!is_array($items) || $items === [] || !array_is_list($items) || array_filter($items, is_array(...)) !== $items) {
                return $this->error(400, 'bad_json', lang('Api.bad_json'));
            }
            if (count($items) > self::MAX_ITEMS) {
                return $this->error(413, 'too_many', lang('Channels.too_many', [self::MAX_ITEMS]));
            }
            set_time_limit(300);
            $mapping = Mapping::of($key);

            return $this->response->setJSON(['data' => (new ProductImport($mapping->channel, $mapping->fields))->run($items)]);
        });
    }

    /** The names that a product can have, and the values that each one accepts. */
    public function fields(): ResponseInterface
    {
        return $this->answer(function (array $key): ResponseInterface {
            $mapping = Mapping::of($key);
            $all = (new CatalogFields())->all();
            $fields = [];
            foreach ($mapping->readable($key) as $row) {
                $field = $all[$row['field']] ?? null;
                if ($field === null) {
                    continue;
                }
                $fields[] = array_filter([
                    'in' => strstr($row['field'], '.', true),
                    'name' => $row['path'],
                    'title' => $field['title'],
                    'required' => !empty($field['required']),
                    'read_only' => !empty($field['export']),
                    'values' => isset($field['options']) ? array_values(array_map(strval(...), $field['options'])) : null,
                ], static fn (mixed $value): bool => $value !== null);
            }

            return $this->response->setJSON(['data' => $fields, 'variants_in' => $mapping->channel['variant_path'] ?: null]);
        });
    }

    /** Passports that were published, with the address of their QR code. */
    public function passports(): ResponseInterface
    {
        return $this->answer(function (array $key): ResponseInterface {
            if (!service('modules')->isEnabled('passports')) {
                return $this->error(404, 'not_found', lang('Api.not_found'));
            }
            [$page, $size] = $this->page();
            $sku = $this->request->getGet('sku');
            $where = ['current_version >' => 0];
            if (is_string($sku) && $sku !== '') {
                $where['product_id'] = model(ProductModel::class, false)->where('sku', $sku)->first()['id'] ?? 0;
            }
            $total = model(PassportModel::class, false)->where($where)->countAllResults();
            $rows = model(PassportModel::class, false)->where($where)->orderBy('id')->findAll($size, ($page - 1) * $size);
            $skus = $rows === [] ? [] : array_column(
                model(ProductModel::class, false)->select('id, sku')->whereIn('id', array_column($rows, 'product_id'))->findAll(),
                'sku',
                'id',
            );

            return $this->list(array_map(static fn (array $row): array => [
                'uid' => $row['uid'],
                'url' => $row['upi'],
                'sku' => $skus[$row['product_id']] ?? null,
                'name' => $row['name'],
                'granularity' => $row['granularity'],
                'version' => (int) $row['current_version'],
                'withdrawn' => $row['status'] === 'withdrawn',
            ], $rows), $page, $size, $total);
        });
    }

    public function missing(): ResponseInterface
    {
        return $this->answer(fn (): ResponseInterface => $this->error(404, 'not_found', lang('Api.not_found')));
    }

    /** @param callable(array): ResponseInterface $task Runs in the company of the key. */
    private function answer(callable $task): ResponseInterface
    {
        $this->response->setHeader('Cache-Control', 'no-store')->setHeader('X-Content-Type-Options', 'nosniff');
        $asked = $this->request->getGet('lang');
        $asked = in_array($asked, config(App::class)->supportedLocales, true) ? $asked : null;
        // The messages are for whoever programs the other system.
        service('language')->setLocale($asked ?? 'en');
        $address = 'api-bad-' . md5($this->request->getIPAddress());
        $key = Keys::find($this->request->getHeaderLine('Authorization'));
        if ($key === null) {
            return service('throttler')->check($address, self::BAD_PER_MINUTE, MINUTE)
                ? $this->error(401, 'bad_key', lang('Api.bad_key'))->setHeader('WWW-Authenticate', 'Bearer')
                : $this->error(429, 'too_many_requests', lang('Api.too_many_requests'))->setHeader('Retry-After', '60');
        }
        if (!service('throttler')->check('api-' . $key['id'], self::PER_MINUTE, MINUTE)) {
            return $this->error(429, 'too_many_requests', lang('Api.too_many_requests'))->setHeader('Retry-After', '60');
        }
        service('audit')->actAs('system', 0, 'API: ' . $key['name']);
        try {
            return service('tenantContext')->run(
                (int) $key['client_id'],
                static fn (): ResponseInterface => Translations::in($asked, static fn (): ResponseInterface => $task($key)),
            );
        } catch (ChannelException $error) {
            return $this->error(422, 'refused', $error->getMessage());
        } catch (\Throwable $error) {
            log_message('error', '[api] ' . $error);

            return $this->error(500, 'server_error', lang('Api.server_error'));
        }
    }

    private function export(array $key, array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $mapping = Mapping::of($key);

        return (new ProductExport($mapping->channel, $mapping->readable($key)))->items(array_map(intval(...), $ids));
    }

    /** @return array{0: int, 1: int} */
    private function page(): array
    {
        $number = fn (string $name, int $default): int => max(1, (int) filter_var($this->request->getGet($name), FILTER_VALIDATE_INT, ['options' => ['default' => $default, 'max_range' => 1000000]]));

        return [$number('page', 1), min(self::MAX_PER_PAGE, $number('per_page', self::PER_PAGE))];
    }

    private function list(array $items, int $page, int $size, int $total): ResponseInterface
    {
        return $this->response->setJSON([
            'data' => $items,
            'meta' => ['page' => $page, 'per_page' => $size, 'total' => $total, 'pages' => (int) ceil($total / $size)],
        ]);
    }

    private function error(int $status, string $code, string $message): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON(['error' => ['code' => $code, 'message' => $message]]);
    }
}
